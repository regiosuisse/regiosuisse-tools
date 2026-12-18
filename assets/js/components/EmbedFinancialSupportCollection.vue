<template>

    <div class="embed-financial-support-collection" :class="[$env.INSTANCE_ID+'-financial-support-collection', {'is-responsive': responsive}]">

        <transition name="embed-financial-support-collection-list" mode="out-in">

            <div class="embed-financial-support-collection-list" v-if="!isLoading">

                <button class="embed-financial-support-collection-list-item"
                        v-for="financialSupport in financialSupports"
                        :aria-label="translateField(financialSupport, 'name', locale)"
                        @click.stop="clickShowFinancialSupport(financialSupport)">

                    <span class="embed-financial-support-collection-list-item-content">

                        <h3 class="embed-financial-support-collection-list-item-content-title">
                            {{ translateField(financialSupport, 'name', locale) }}
                        </h3>

                        <p class="embed-financial-support-collection-list-item-content-description">
                            {{ $helpers.textExcerpt($helpers.stripHTML(translateField(financialSupport, 'description', locale)), 173, '...') }}
                        </p>

                        <span class="embed-financial-support-collection-list-item-content-tags">

                            <span class="embed-financial-support-collection-list-item-content-tags-item"
                                  v-for="topic in financialSupport.topics.filter(e => getTopicById(e.id))">
                                <div class="embed-financial-support-collection-list-item-content-tags-item-icon"
                                     v-if="getTopicById(topic.id).icon" v-html="getTopicById(topic.id).icon"></div>
                                {{ translateField(getTopicById(topic.id), 'name', locale) }}
                            </span>

                        </span>

                    </span>

                </button>

            </div>

        </transition>

        <transition name="embed-financial-support-collection-overlay" mode="out-in">

            <div class="embed-financial-support-collection-overlay"
                 v-if="financialSupport"
                 @click="clickHideFinancialSupport()"
                 role="dialog"
                 aria-modal="true"
                 ref="financialSupportDialog"
                 tabindex="-1"
                 :aria-label="translateField(financialSupport, 'name', locale)">

                <EmbedFinancialSupportsView :financialSupport="financialSupport" :locale="locale" @click.stop
                                            @clickClose="clickHideFinancialSupport()"></EmbedFinancialSupportsView>

            </div>

        </transition>

    </div>

</template>

<script>

import {mapGetters} from 'vuex';
import { translateField } from '../utils/filters';
import EmbedFinancialSupportsView from './EmbedFinancialSupportsView';
import {track} from '../utils/logger';
import api from '../api';

export default {

    components: {
        EmbedFinancialSupportsView,
    },

    data() {
        return {
            isLoading: false,
            financialSupports: [],
            financialSupport: null,
            lastFocusedElement: null,
        };
    },

    computed: {
        locale () {
            return this.$clientOptions?.locale || 'de';
        },
        responsive () {
            return this.$clientOptions?.responsive ?? true;
        },
        collectionId () {
            return this.$clientOptions?.collectionId;
        },
        disableTelemetry () {
            return this.$clientOptions?.disableTelemetry || false;
        },
        ...mapGetters({
            getTopicById: 'topics/getById',
        }),
    },

    methods: {

        translateField,

        keyUp (event) {

            if(event.key === 'Escape' && this.financialSupport) {
                this.clickHideFinancialSupport();
            }

        },

        clickShowFinancialSupport(financialSupport) {

            this.lastFocusedElement = document.activeElement;

            if(!this.disableTelemetry) {
                track('Financial Support Collection Navigation', 'Show Financial Support', {
                    id: financialSupport.id,
                    name: translateField(financialSupport, 'name', this.locale),
                    collectionId: this.collectionId,
                });
            }

            this.financialSupport = financialSupport;

            this.$nextTick(() => {
                if(this.$refs.financialSupportDialog) {
                    this.$refs.financialSupportDialog.focus();
                }
            });

        },

        clickHideFinancialSupport() {

            if(!this.disableTelemetry) {
                track('Financial Support Collection Navigation', 'Hide Financial Support', {
                    id: this.financialSupport.id,
                    name: translateField(this.financialSupport, 'name', this.locale),
                    collectionId: this.collectionId,
                });
            }

            this.financialSupport = null;

            this.$nextTick(() => {
                if(this.lastFocusedElement && typeof this.lastFocusedElement.focus === 'function') {
                    this.lastFocusedElement.focus();
                }
            });

        },

        reload() {
            this.isLoading = true;

            return api.financialSupportCollections.getPublic(this.collectionId).then((response) => {

                let collection = response.data;

                this.financialSupports = [
                    ...collection.financialSupports,
                ];

                this.isLoading = false;

                if(!this.disableTelemetry) {
                    track('Financial Support Collection', 'Load', {
                        id: this.collectionId,
                        title: collection.title,
                    });
                }

            });
        },

    },

    mounted() {
        if(!this.collectionId) {
            console.error('No collection id given!');
            return;
        }

        window.addEventListener('keyup', this.keyUp);

        this.reload();

        Promise.all([
            this.$store.dispatch('authorities/loadAll'),
            this.$store.dispatch('projectTypes/loadAll'),
            this.$store.dispatch('beneficiaries/loadAll'),
            this.$store.dispatch('topics/loadAll'),
            this.$store.dispatch('instruments/loadAll'),
            this.$store.dispatch('geographicRegions/loadAll'),
            this.$store.dispatch('states/loadAll'),
        ]).then(() => {});
    },

    beforeUnmount() {
        window.removeEventListener('keyup', this.keyUp);
    }

};

</script>
