<template>
  <div class="vote-container">
    <div class="vote-card">
      <h2>Голосование за согласование маршрута</h2>
      
      <div v-if="loading" class="loading">
        <a-spin tip="Загрузка..." />
      </div>
      
      <div v-else-if="error" class="error">
        <a-alert :message="error" type="error" show-icon />
      </div>
      
      <div v-else-if="voted" class="success">
        <a-alert message="Вы уже проголосовали" type="info" show-icon />
      </div>
      
      <div v-else-if="expired" class="expired">
        <a-alert message="Дедлайн голосования истёк" type="warning" show-icon />
      </div>
      
      <div v-else class="vote-form">
        <h3>{{ routeTitle }}</h3>
        <p><strong>Предлагаемая дата:</strong> {{ proposedDate }}</p>
        <p><strong>Ваша организация:</strong> {{ pointName }}</p>
        <p><strong>Дедлайн голосования:</strong> {{ deadline }}</p>
        
        <a-divider />
        
        <a-form layout="vertical">
          <a-form-item label="Ваше решение" required>
            <a-radio-group v-model:value="voteStatus" @change="onStatusChange">
              <a-radio value="confirmed">✅ Подтверждаю</a-radio>
              <a-radio value="rejected">❌ Отклоняю</a-radio>
            </a-radio-group>
          </a-form-item>
          
          <a-form-item 
            v-if="voteStatus === 'rejected'" 
            label="Причина отклонения" 
            required
            :validate-status="commentError ? 'error' : ''"
            :help="commentError"
          >
            <a-textarea 
              v-model:value="comment" 
              :rows="4" 
              placeholder="Укажите причину, почему не можете участвовать..."
            />
          </a-form-item>
          
          <a-button 
            type="primary" 
            block 
            size="large"
            :loading="submitting"
            @click="submitVote"
          >
            Отправить голос
          </a-button>
        </a-form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import { message } from 'ant-design-vue'

const route = useRoute()
const router = useRouter()

const token = ref('')
const loading = ref(true)
const submitting = ref(false)
const error = ref(null)
const voted = ref(false)
const expired = ref(false)

const routeTitle = ref('')
const pointName = ref('')
const proposedDate = ref('')
const deadline = ref('')

const voteStatus = ref(null)
const comment = ref('')
const commentError = ref('')

onMounted(async () => {
  token.value = route.params.token
  await checkVoteStatus()
})

const checkVoteStatus = async () => {
  try {
    loading.value = true
    const res = await axios.get(`/api/vote/${token.value}/status`)
    
    if (res.data.already_voted) {
      voted.value = true
    } else if (res.data.expired) {
      expired.value = true
    } else {
      routeTitle.value = res.data.route_title
      pointName.value = res.data.point_name
      proposedDate.value = res.data.proposed_date
      deadline.value = res.data.deadline
    }
  } catch (err) {
    error.value = err.response?.data?.message || 'Ошибка загрузки данных'
  } finally {
    loading.value = false
  }
}

const onStatusChange = () => {
  if (voteStatus.value === 'confirmed') {
    comment.value = ''
    commentError.value = ''
  }
}

const submitVote = async () => {
  if (!voteStatus.value) {
    message.error('Выберите решение')
    return
  }
  
  if (voteStatus.value === 'rejected' && !comment.value.trim()) {
    commentError.value = 'Укажите причину отклонения'
    return
  }
  
  commentError.value = ''
  submitting.value = true
  
  try {
    await axios.post(`/api/vote/${token.value}`, {
      status: voteStatus.value,
      comment: comment.value
    })
    
    message.success('Ваш голос учтён! Спасибо.')
    
    // Через 2 секунды перенаправляем на главную
    setTimeout(() => {
      router.push('/')
    }, 2000)
    
  } catch (err) {
    const msg = err.response?.data?.message || 'Ошибка при отправке голоса'
    message.error(msg)
    if (err.response?.status === 403) {
      expired.value = true
    }
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.vote-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  padding: 20px;
}

.vote-card {
  background: white;
  border-radius: 16px;
  padding: 32px;
  max-width: 600px;
  width: 100%;
  box-shadow: 0 20px 40px rgba(0,0,0,0.1);
}

h2 {
  text-align: center;
  color: #333;
  margin-bottom: 24px;
}

h3 {
  color: #1890ff;
  margin-bottom: 16px;
}

.loading, .error, .success, .expired {
  text-align: center;
  padding: 40px;
}

.vote-form {
  margin-top: 16px;
}
</style>