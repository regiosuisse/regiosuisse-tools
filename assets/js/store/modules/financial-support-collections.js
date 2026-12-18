import api from '../../api';

const state = () => ({
    all: [],
    financialSupportCollection: {},
});

const getters = {

    getById: (state) => (id) => {
        return state.all.find(item => item.id === id);
    },

};

const actions = {

    loadAll ({ commit }) {
        commit('loaders/showLoader', 'financialSupportCollections', { root: true });
        return api.financialSupportCollections.getAll().then((response) => {
            commit('loaders/hideLoader', 'financialSupportCollections', { root: true });
            commit('setAll', response.data);
        });
    },

    load ({ commit }, id) {
        commit('loaders/showLoader', 'financialSupportCollections/'+id, { root: true });
        return api.financialSupportCollections.get(id).then((response) => {
            commit('loaders/hideLoader', 'financialSupportCollections/'+id, { root: true });
            commit('set', response.data);
        });
    },

    create ({ commit }, payload) {
        commit('loaders/showLoader', 'financialSupportCollections/create', { root: true });
        return api.financialSupportCollections.create(payload).then((response) => {
            commit('loaders/hideLoader', 'financialSupportCollections/create', { root: true });
            commit('set', response.data);
        });
    },

    update ({ commit }, payload) {
        commit('loaders/showLoader', 'financialSupportCollections/'+payload.id, { root: true });
        return api.financialSupportCollections.update(payload.id, payload).then((response) => {
            commit('loaders/hideLoader', 'financialSupportCollections/'+payload.id, { root: true });
            commit('set', response.data);
        });
    },

    delete ({ commit }, id) {
        commit('loaders/showLoader', 'financialSupportCollections/'+id, { root: true });
        return api.financialSupportCollections.delete(id).then((response) => {
            commit('loaders/hideLoader', 'financialSupportCollections/'+id, { root: true });
            commit('remove', id);
        });
    },

};

const mutations = {

    setAll (state, financialSupportCollections) {
        state.all = financialSupportCollections;
    },

    set (state, financialSupportCollection) {
        state.financialSupportCollection = financialSupportCollection;
    },

    remove (state, id) {
        state.all = state.all.filter((financialSupportCollection) => {
            return parseInt(financialSupportCollection.id) !== parseInt(id);
        });
    },

};

export default {
    namespaced: true,
    state,
    getters,
    actions,
    mutations
};