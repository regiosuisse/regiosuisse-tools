<template>

    <div class="financial-support-collection-component">

        <div class="financial-support-collection-component-form">

            <div class="financial-support-collection-component-form-header">

                <h3>Finanzhilfe-Kollektion erstellen</h3>

                <div class="financial-support-collection-component-form-header-actions">
                    <a class="button error" @click="clickDelete()" v-if="financialSupportCollection.id">Löschen</a>
                    <a class="button warning" @click="clickCancel()">Abbrechen</a>
                    <a class="button primary" @click="clickSave()">Speichern</a>
                </div>

            </div>

            <div class="financial-support-collection-component-form-section">

                <div class="row">
                    <div class="col-md-6">
                        <label for="title">Name</label>
                        <input id="title" type="text" class="form-control" v-model="financialSupportCollection.title">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <label for="description">Beschreibung</label>
                        <textarea name="description" id="description" class="form-control" rows="4" v-model="financialSupportCollection.description"></textarea>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <a class="button warning"
                           v-if="!financialSupportCollection.isDynamic"
                           @click="clickIsDynamic()">Dynamisches Suchprofil aktivieren</a>
                        <a class="button primary"
                           v-else
                           @click="clickIsDynamic()">Dynamisches Suchprofil deaktivieren</a>
                    </div>
                </div>

            </div>

            <div class="financial-supports-component">

                <div class="financial-supports-component-content financial-supports-component-content-selection" v-if="!financialSupportCollection.isDynamic">

                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Bezeichnung</th>
                                <th>&nbsp;</th>
                                <th>&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody v-if="!financialSupportCollection.selection.length">
                            <tr>
                                <td colspan="4"><em>Keine Finanzhilfen ausgewählt.</em></td>
                            </tr>
                        </tbody>
                        <draggable v-else :list="financialSupportCollection.selection" :tag="'tbody'" item-key="id">
                            <template #item="{element}">
                                <tr>
                                    <td>{{ element.id }}</td>
                                    <td>{{ getFinancialSupportById(element.id) ? translateField(getFinancialSupportById(element.id), 'name') : '' }}</td>
                                    <td><a @click.stop="clickPreview(element)">Vorschau</a></td>
                                    <td style="text-align: right">
                                        <a @click="clickFinancialSupport(element)" class="error" style="cursor: pointer">Entfernen</a>
                                    </td>
                                </tr>
                            </template>
                        </draggable>
                    </table>

                </div>

                <div class="financial-supports-component-filter">

                    <transition name="fade" mode="out-in">
                        <div class="loading-indicator" v-if="isLoading('financialSupports')"></div>
                    </transition>

                    <div class="row" v-if="!financialSupportCollection.isDynamic">
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label for="term">Suchbegriff</label>
                                <input id="term" type="text" class="form-control" v-model="term" @change="changeForm()">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <div class="select-wrapper">
                                    <select id="status" class="form-control" @change="addFilter({type: 'status', value: $event.target.value}); $event.target.value = null;">
                                        <option></option>
                                        <option :value="'public'">Öffentlich</option>
                                        <option :value="'draft'">Entwurf</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label for="projectType">Projekttyp</label>
                                <div class="select-wrapper">
                                    <select id="projectType" class="form-control" @change="addFilter({type: 'projectType', value: $event.target.value}); $event.target.value = null;">
                                        <option></option>
                                        <option v-for="projectType in projectTypes.filter(projectType => !projectType.context || projectType.context === 'financial-support')">{{projectType.name}}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label for="beneficiary">Begünstigte</label>
                                <div class="select-wrapper">
                                    <select id="beneficiary" class="form-control" @change="addFilter({type: 'beneficiary', value: $event.target.value}); $event.target.value = null;">
                                        <option></option>
                                        <option v-for="beneficiary in beneficiaries.filter(beneficiary => !beneficiary.context || beneficiary.context === 'financial-support')">{{beneficiary.name}}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label for="topic">Thema</label>
                                <div class="select-wrapper">
                                    <select id="topic" class="form-control" @change="addFilter({type: 'topic', value: $event.target.value}); $event.target.value = null;">
                                        <option></option>
                                        <option v-for="topic in topics.filter(topic => !topic.context || topic.context === 'financial-support')">{{topic.name}}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label for="instrument">Unterstützungsart</label>
                                <div class="select-wrapper">
                                    <select id="instrument" class="form-control" @change="addFilter({type: 'instrument', value: $event.target.value}); $event.target.value = null;">
                                        <option></option>
                                        <option v-for="instrument in instruments.filter(instrument => !instrument.context || instrument.context === 'financial-support')">{{instrument.name}}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label for="geographicRegion">Geographische Region</label>
                                <div class="select-wrapper">
                                    <select id="geographicRegion" class="form-control" @change="addFilter({type: 'geographicRegion', value: $event.target.value}); $event.target.value = null;">
                                        <option></option>
                                        <option v-for="geographicRegion in geographicRegions.filter(geographicRegion => !geographicRegion.context || geographicRegion.context === 'financial-support')">{{geographicRegion.name}}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="form-group">
                                <label for="state">Kanton</label>
                                <div class="select-wrapper">
                                    <select id="state" class="form-control" @change="addFilter({type: 'state', value: $event.target.value}); $event.target.value = null;">
                                        <option></option>
                                        <option v-for="state in states.filter(state => !state.context || state.context === 'financial-support')">{{state.name}}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="financial-supports-component-filter-tags">
                        <div class="tag" v-for="filter of financialSupportCollection.filters" @click="removeFilter({type: filter.type, value: filter.value})">
                            <strong v-if="filter.type === 'status'">Status:</strong>
                            <strong v-if="filter.type === 'projectType'">Projekttyp:</strong>
                            <strong v-if="filter.type === 'beneficiary'">Begünstigte:</strong>
                            <strong v-if="filter.type === 'topic'">Thema:</strong>
                            <strong v-if="filter.type === 'instrument'">Unterstützungsart:</strong>
                            <strong v-if="filter.type === 'geographicRegion'">Geographische Region:</strong>
                            <strong v-if="filter.type === 'state'">Kanton:</strong>
                            <template v-if="['status'].includes(filter.type)">
                                &nbsp;{{ filter.value === 'public' ? 'Öffentlich' : 'Entwurf' }}
                            </template>
                            <template v-else>
                                &nbsp;{{ filter.value }}
                            </template>
                        </div>
                    </div>

                </div>

                <div class="financial-supports-component-content">

                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Bezeichnung</th>
                                <th>&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="financialSupport in unselectedFinancialSupports"
                                class="clickable"
                                @click="clickFinancialSupport(financialSupport)">
                                <td>{{ financialSupport.id }}</td>
                                <td>{{ translateField(financialSupport, 'name') }}</td>
                                <td><a @click.stop="clickPreview(financialSupport)">Vorschau</a></td>
                            </tr>
                        </tbody>
                    </table>

                    <br><a @click="clickLoadMore()" class="button" v-if="!isLoadedFully">Mehr Finanzhilfen laden</a>

                </div>

            </div>

        </div>

        <div class="financial-support-collection-component-overlay" v-if="previewFinancialSupport" @click="previewFinancialSupport = null">

            <EmbedFinancialSupportsView @click.stop @clickClose="previewFinancialSupport = null"
                                        :financialSupport="previewFinancialSupport" :locale="'de'"></EmbedFinancialSupportsView>

        </div>

        <transition name="fade">
            <Modal v-if="modal" :config="modal"></Modal>
        </transition>

    </div>

</template>

<script>
    import {mapGetters, mapState} from 'vuex';
    import draggable from 'vuedraggable';
    import {translateField} from '../utils/filters';
    import EmbedFinancialSupportsView from './EmbedFinancialSupportsView';
    import Modal from "./Modal.vue";

    export default {
        data() {
            return {
                financialSupports: [],
                previewFinancialSupport: null,
                term: '',
                financialSupportCollection: {
                    title: '',
                    description: '',
                    isDynamic: false,
                    selection: [],
                    filters: [],
                },
                limit: 100,
                offset: 0,
                isLoadedFully: false,
                modal: null,
            };
        },
        components: {
            Modal,
            draggable,
            EmbedFinancialSupportsView,
        },
        computed: {
            ...mapState({
                projectTypes: state => state.projectTypes.all,
                beneficiaries: state => state.beneficiaries.all,
                topics: state => state.topics.all,
                instruments: state => state.instruments.all,
                geographicRegions: state => state.geographicRegions.all,
                states: state => state.states.all,
                selectedFinancialSupportCollection: state => state.financialSupportCollections.financialSupportCollection,
            }),
            ...mapGetters({
                isLoading: 'loaders/isLoading',
                getFinancialSupportById: 'financialSupports/getById',
            }),
            unselectedFinancialSupports() {
                return this.financialSupports.filter((financialSupport) => {
                    return this.financialSupportCollection.isDynamic || !this.isSelected(financialSupport);
                });
            },
        },
        methods: {
            translateField,
            changeForm () {
                this.reloadFinancialSupports();
            },
            getFilterParams () {
                let params = {};
                params.term = this.term;

                this.financialSupportCollection.filters.forEach((filter) => {
                    if(!params[filter.type]) {
                        params[filter.type] = [];
                    }
                    params[filter.type].push(filter.value);
                });

                params.limit = this.limit;
                params.offset = this.offset;

                return params;
            },
            reloadFinancialSupports () {
                this.isLoadedFully = false;
                this.offset = 0;
                return this.$store.dispatch('financialSupports/loadFiltered', this.getFilterParams()).then((financialSupports) => {
                    this.financialSupports = [
                        ...financialSupports,
                    ];
                });
            },
            clickLoadMore () {
                this.offset += this.limit;
                this.$store.dispatch('financialSupports/loadFiltered', this.getFilterParams()).then((financialSupports) => {
                    if(!financialSupports.length) {
                        this.isLoadedFully = true;
                    }
                    this.financialSupports = [
                        ...this.financialSupports,
                        ...financialSupports,
                    ];
                });
            },
            addFilter (filter) {
                if(!filter.value) {
                    return;
                }
                if(this.financialSupportCollection.filters.filter(f => f.type === filter.type).find(f => f.value === filter.value)) {
                    return;
                }
                this.financialSupportCollection.filters.push(filter);
                this.changeForm();
            },
            removeFilter (filter) {
                let f = this.financialSupportCollection.filters.filter(f => f.type === filter.type).find(f => f.value === filter.value);
                if(f) {
                    this.financialSupportCollection.filters.splice(this.financialSupportCollection.filters.indexOf(f), 1);
                }
                this.changeForm();
            },
            clickFinancialSupport (financialSupport) {

                if(this.financialSupportCollection.isDynamic) {
                    return false;
                }

                if(this.isSelected(financialSupport)) {
                    let index = this.financialSupportCollection.selection.findIndex((obj) => obj.id === financialSupport.id);

                    if(index >= 0) {
                        this.financialSupportCollection.selection.splice(index, 1);
                        return;
                    }
                }

                this.financialSupportCollection.selection.push({id: financialSupport.id});

            },
            isSelected (financialSupport) {
                if(this.financialSupportCollection.isDynamic) {
                    return false;
                }
                return this.financialSupportCollection.selection.find(f => financialSupport.id === f.id);
            },
            clickIsDynamic() {
                this.financialSupportCollection.isDynamic = !this.financialSupportCollection.isDynamic;
                this.term = '';
                if(!this.financialSupportCollection.isDynamic) {
                    this.financialSupportCollection.filters = [];
                }
                this.reloadFinancialSupports();
            },
            clickDelete () {
                this.modal = {
                    title: 'Eintrag löschen',
                    description: 'Sind Sie sicher dass Sie diesen Eintrag unwiderruflich löschen möchten?',
                    actions: [
                        {
                            label: 'Endgültig löschen',
                            class: 'error',
                            onClick: () => {
                                this.$store.dispatch('financialSupportCollections/delete', this.financialSupportCollection.id).then(() => {
                                    this.$router.push('/financial-support-collections');
                                });
                            }
                        },
                        {
                            label: 'Abbrechen',
                            class: 'warning',
                            onClick: () => {
                                this.modal = null;
                            }
                        }
                    ],
                };
            },
            clickCancel () {
                this.$router.push('/financial-support-collections');
            },
            clickSave () {
                if(!this.financialSupportCollection.title.trim()) {
                    return alert('Geben Sie bitte einen Titel an um die Kollektion zu speichern.');
                }

                if(this.financialSupportCollection.id) {
                    return this.$store.dispatch('financialSupportCollections/update', this.financialSupportCollection).then(() => {
                        this.$router.push('/financial-support-collections');
                    });
                }

                this.$store.dispatch('financialSupportCollections/create', this.financialSupportCollection).then(() => {
                    this.$router.push('/financial-support-collections');
                });
            },
            clickPreview (financialSupport) {
                this.$store.dispatch('financialSupports/load', financialSupport.id).then(() => {
                    this.previewFinancialSupport = this.$store.state.financialSupports.financialSupport;
                });
            },
            reload() {
                this.$store.dispatch('financialSupports/loadAll');

                if(this.$route.params.id) {
                    this.$store.commit('financialSupportCollections/set', {});
                    this.$store.dispatch('financialSupportCollections/load', this.$route.params.id).then(() => {
                        this.financialSupportCollection = {...this.selectedFinancialSupportCollection};
                        this.reloadFinancialSupports();
                    });

                    return;
                }

                this.reloadFinancialSupports();
            },
        },
        created () {
            this.reload();
        }
    }
</script>
