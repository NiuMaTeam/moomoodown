import { defineStore } from 'pinia'

export const useNotificationStore = defineStore('notification', {
  state: () => ({
    id: 0,
    visible: false,
    message: '',
    type: 'info',
    timeout: 3000,
  }),
  actions: {
    show(message, type = 'info', timeout = 3000) {
      this.id += 1
      this.message = message
      this.type = type
      this.timeout = timeout
      this.visible = true
    },
    success(message, timeout) { this.show(message, 'success', timeout) },
    error(message, timeout) { this.show(message, 'error', timeout) },
    warning(message, timeout) { this.show(message, 'warning', timeout) },
    close() { this.visible = false },
  },
})
