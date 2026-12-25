import api from './api';

export const reservationsService = {
  list(params = {}) {
    return api.get('/reservations', { params }).then((r) => r.data);
  },
  create(trajetId, nbPlaces) {
    return api
      .post(`/trajets/${trajetId}/reservations`, { nb_places: nbPlaces })
      .then((r) => r.data);
  },
  updateStatut(reservationId, statut) {
    return api
      .patch(`/reservations/${reservationId}/statut`, { statut })
      .then((r) => r.data);
  },
};