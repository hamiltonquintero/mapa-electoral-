import api from './api'

export const authService = {
  login: (credentials) =>
    api.post('/auth/login', credentials),

  verify2fa: (payload) =>
    api.post('/auth/verify-2fa', payload),

  logout: () =>
    api.post('/auth/logout'),

  me: () =>
    api.get('/auth/me'),

  setup2fa: () =>
    api.post('/2fa/setup'),

  enable2fa: (code, password) =>
    api.post('/2fa/enable', { code, password }),

  disable2fa: (code, password) =>
    api.post('/2fa/disable', { code, password }),

  status2fa: () =>
    api.get('/2fa/status'),
}
