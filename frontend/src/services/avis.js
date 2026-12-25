import api from './api';

export const avisService = {
  forUser(userId, params = {}) {
    return api.get(`/users/${userId}/avis`, { params }).then((r) => r.data);
  },
  create(trajetId, payload) {
    return api.post(`/trajets/${trajetId}/avis`, payload).then((r) => r.data);
  },
};