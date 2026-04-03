<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ApprovalRequest;
use App\Models\RequestPoint;
use App\Models\PointRoute;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ApprovalController extends Controller
{
    // 1. Создание заявки
    public function createRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
        'route_id' => 'required|exists:route,id',
        'proposed_date' => 'required|date',
        'start_time' => 'required|date_format:H:i',
        'deadline' => 'required|date|after:now',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    DB::beginTransaction();
    try {
        $approvalRequest = ApprovalRequest::create([
            'route_id' => $request->route_id,
            'proposed_date' => $request->proposed_date,
            'start_time' => $request->start_time,
            'deadline' => $request->deadline,
            'status' => 'pending',
            'created_by' => auth()->id(),
        ]);

        $points = PointRoute::where('route_id', $request->route_id)
            ->with('point')
            ->orderBy('order_index')
            ->get();

        $debugLinks = []; // для отладки

        foreach ($points as $pointRoute) {
            $token = Str::random(64);
            RequestPoint::create([
                'request_id' => $approvalRequest->id,
                'point_id' => $pointRoute->point_id,
                'token' => $token,
            ]);
            
            // Сохраняем ссылки для отладки
            $debugLinks[] = [
                'point' => $pointRoute->point->name ?? 'Неизвестно',
                'email' => $pointRoute->point->email ?? 'не указан',
                'vote_url' => url('/vote/' . $token)
            ];
        }

        DB::commit();
        
        // Возвращаем заявку И ссылки для отладки
        return response()->json([
            'success' => true, 
            'data' => $approvalRequest,
            'debug_links' => $debugLinks  // ← здесь будут ссылки
        ], 201);
        
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false, 
            'message' => $e->getMessage()
        ], 500);
    }
}

    // 2. Список заявок
    public function getRequests()
    {
        $requests = ApprovalRequest::with('route')->orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'data' => $requests]);
    }

    // 3. Получить одну заявку
    public function getRequest($id)
    {
        try {
            $request = ApprovalRequest::with(['route', 'requestPoints.point'])
                ->find($id);
            
            if (!$request) {
                return response()->json(['success' => false, 'message' => 'Заявка не найдена'], 404);
            }
            
            return response()->json(['success' => true, 'data' => $request]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false, 
                'message' => 'Ошибка: ' . $e->getMessage()
            ], 500);
        }
    }

    // 4. Удалить заявку
    public function deleteRequest($id)
    {
        $request = ApprovalRequest::findOrFail($id);
        $request->delete();
        return response()->json(['success' => true]);
    }

    // 5. Голосование
    public function vote(Request $request, $token)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:confirmed,rejected',
            'comment' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $requestPoint = RequestPoint::where('token', $token)->firstOrFail();
        
        $approvalRequest = $requestPoint->request;
        if (Carbon::now()->gt($approvalRequest->deadline)) {
            return response()->json(['success' => false, 'message' => 'Дедлайн истёк'], 403);
        }
        
        if ($requestPoint->status !== 'waiting') {
            return response()->json(['success' => false, 'message' => 'Уже проголосовали'], 403);
        }
        
        $requestPoint->update([
            'status' => $request->status,
            'comment' => $request->comment,
            'voted_at' => Carbon::now(),
        ]);
        
        return response()->json(['success' => true]);
    }
}