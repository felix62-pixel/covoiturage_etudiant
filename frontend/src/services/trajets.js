import api from './api';

export const trajetsService = {
  list(params = {}) {
    return api.get('/trajets', { params }).then((r) => r.data);
  },
  show(id) {
    return api.get(`/trajets/${id}`).then((r) => r.data);
  },
  create(payload) {
    return api.post('/trajets', payload).then((r) => r.data);
  },
  updateStatut(id, statut) {
    return api.post(`/trajets/${id}/statut`, { statut }).then((r) => r.data);
  },
  positions(id) {
    return api.get(`/trajets/${id}/positions`).then((r) => r.data);
  },
  sendPosition(id, coords) {
    return api.post(`/trajets/${id}/positions`, coords).then((r) => r.data);
  },
};