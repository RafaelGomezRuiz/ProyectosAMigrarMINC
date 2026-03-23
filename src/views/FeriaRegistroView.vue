<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useFeriaBonusStore } from '@/stores/feriaBonusStore'

import Card from 'primevue/card'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'

const router = useRouter()
const feriaStore = useFeriaBonusStore()

const form = reactive({
  first_name: '',
  last_name: '',
  name: '',
  email: '',
  phone: '',
  avatar_url: '',
  password: '',
  password_confirmation: '',
})

const localError = ref('')
const createdUser = ref(null)

async function submit() {
  localError.value = ''
  feriaStore.clearMessages()

  if (!form.email || !form.password || !form.password_confirmation) {
    localError.value = 'Email, contraseña y confirmación son obligatorios.'
    return
  }

  if (form.password !== form.password_confirmation) {
    localError.value = 'La confirmación de contraseña no coincide.'
    return
  }

  try {
    const user = await feriaStore.createParticipant({ ...form })
    createdUser.value = user
    feriaStore.setSelectedUserId(user.id)
  } catch {
    // error mostrado desde store
  }
}

function goToHome() {
  router.push({ name: 'FeriaHome' })
}
</script>

<template>
  <div class="space-y-4">
    <Card>
      <template #title>Registrar participante</template>
      <template #subtitle>Feria del Libro del Cibao</template>
      <template #content>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium mb-1">Nombre</label>
            <InputText v-model="form.first_name" class="w-full" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Apellido</label>
            <InputText v-model="form.last_name" class="w-full" />
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium mb-1">Nombre completo (opcional)</label>
            <InputText v-model="form.name" class="w-full" placeholder="Se genera si lo dejas vacío" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Email</label>
            <InputText v-model="form.email" type="email" class="w-full" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Teléfono</label>
            <InputText v-model="form.phone" class="w-full" />
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium mb-1">Avatar URL (opcional)</label>
            <InputText v-model="form.avatar_url" class="w-full" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Contraseña</label>
            <InputText v-model="form.password" type="password" class="w-full" />
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Confirmar contraseña</label>
            <InputText v-model="form.password_confirmation" type="password" class="w-full" />
          </div>
        </div>

        <div class="mt-4 space-y-3">
          <Message v-if="localError" severity="error" :closable="false">{{ localError }}</Message>
          <Message v-if="feriaStore.error" severity="error" :closable="false">{{ feriaStore.error }}</Message>
          <Message v-if="feriaStore.success" severity="success" :closable="false">{{ feriaStore.success }}</Message>
          <Message v-if="createdUser?.qr_public_code" severity="info" :closable="false">
            Código QR público generado: <b>{{ createdUser.qr_public_code }}</b>
          </Message>
        </div>
      </template>
      <template #footer>
        <div class="flex flex-wrap gap-2 justify-end">
          <Button label="Volver al panel" severity="secondary" outlined @click="goToHome" />
          <Button label="Registrar participante" icon="pi pi-user-plus" :loading="feriaStore.creatingParticipant" @click="submit" />
        </div>
      </template>
    </Card>
  </div>
</template>
