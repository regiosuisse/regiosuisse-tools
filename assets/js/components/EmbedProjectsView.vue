<template>

    <div class="embed-projects-view" :class="$env.INSTANCE_ID+'-projects-view'">

        <div class="embed-projects-view-header">

            <h1 class="embed-projects-view-header-title">{{ translateField(project, 'title', locale) }}</h1>

            <a class="embed-projects-view-header-close" @click="clickClose()"></a>

        </div>

        <div class="embed-projects-view-content">

            <div class="embed-projects-view-content-text" v-html="translateField(project, 'description', locale)"></div>

            <div class="embed-projects-view-content-contacts" v-if="translateField(project, 'contacts', locale)?.length">

                <h4>{{ $t('Kontakt', {}, { locale: locale }) }}</h4>

                <div class="embed-projects-view-content-contacts-contact" v-for="contact in translateField(project, 'contacts', locale)">

                    <p>
                        <template v-if="contact.name">
                            <strong>{{ contact.name }}</strong><br>
                        </template>
                        <template v-if="contact.firstName && contact.lastName">
                            {{ contact.title || '' }} {{ contact.firstName }} {{ contact.lastName }}<br>
                        </template>
                        <template v-if="contact.role">
                            {{ contact.role }}<br>
                        </template>
                        <template v-if="contact.street">
                            {{ contact.street }}<br>
                        </template>
                        <template v-if="contact.zipCode && contact.city">
                            {{ contact.zipCode || '' }} {{ contact.city || '' }}<br>
                        </template>
                        <template v-if="contact.phone">
                            <a :href="'tel:'+contact.phone">{{ contact.phone }}</a><br>
                        </template>
                        <template v-if="contact.email">
                            <a :href="'mailto:'+contact.email">{{ contact.email }}</a><br>
                        </template>
                        <template v-if="contact.website && contact.website.startsWith('http')">
                            <a :href="contact.website" target="_blank">{{ contact.website.split('://', 2)[1] }}</a><br>
                        </template>
                        <template v-if="contact.website && !contact.website.startsWith('http')">
                            <a :href="'http://'+contact.website" target="_blank">{{ contact.website }}</a><br>
                        </template>
                    </p>

                </div>

            </div>

            <div class="embed-projects-view-content-gallery" v-if="(translateField(project, 'images', locale) || []).length > 1">

                <div class="embed-projects-view-content-gallery-image" v-for="image in (translateField(project, 'images', locale) || []).slice(1)">
                    <a @click="clickShowImage(image)">
                        <img :src="$env.HOST+'/api/v1/files/view/'+ image.id +'.' + image.extension" alt="">
                    </a>
                </div>

            </div>

            <div class="embed-projects-view-content-videos" v-if="(translateField(project, 'videos', locale) || []).length">

                <div class="embed-projects-view-content-videos-video" v-for="video in (translateField(project, 'videos', locale) || [])">
                    <iframe :src="parseVideoEmbedUrl(video.url)" frameborder="0"></iframe>
                </div>

            </div>

            <div v-if="templateHook('projectContentAfter', project)" v-html="templateHook('projectContentAfter', project)"></div>

        </div>

        <div class="embed-projects-view-sidebar">

            <div v-if="templateHook('projectSidebarImage', project)" v-html="templateHook('projectSidebarImage', project)"></div>

            <template v-else>
                <div class="embed-projects-view-sidebar-image" v-for="image in (translateField(project, 'images', locale) || []).slice(0, 1)">
                    <a @click="clickShowImage(image)">
                        <img :src="$env.HOST+'/api/v1/files/view/'+ image.id +'.' + image.extension" alt="">
                    </a>
                </div>
            </template>

            <template v-if="statesHTML">
                <h3>{{ $t('Kanton', {}, { locale: locale }) }}</h3>
                <p v-html="statesHTML"></p>
            </template>

            <template v-if="topicsHTML">
                <h3>{{ $t('Thema', {}, { locale: locale }) }}</h3>
                <p v-html="topicsHTML"></p>
            </template>

            <template v-if="programsHTML">
                <h3>{{ $t('Programm', {}, { locale: locale }) }}</h3>
                <p v-html="programsHTML"></p>
            </template>

            <template v-if="project.startDate && project.endDate">
                <h3>{{ $t('Projektdauer', {}, { locale: locale }) }}</h3>
                <p>{{ $helpers.formatDate(project.startDate) }} - {{ $helpers.formatDate(project.endDate) }}</p>
            </template>

            <template v-if="instrumentsHTML">
                <h3>{{ $t('Finanzierung', {}, { locale: locale }) }}</h3>
                <p v-html="instrumentsHTML"></p>
            </template>

            <template v-if="project.projectCosts && parseFloat(project.projectCosts)">
                <h3>{{ $t('Projektkosten', {}, { locale: locale }) }}</h3>
                <p>{{ $helpers.formatCurrency(project.projectCosts) }}</p>
            </template>

            <template v-for="financing in project.financing">
                <h3 v-if="financing.id === 'costsFederation'">{{ $t('Förderung Bund', {}, { locale: locale }) }}</h3>
                <h3 v-if="financing.id === 'costsCanton'">{{ $t('Förderung Kanton(e)', {}, { locale: locale }) }}</h3>
                <h3 v-if="financing.id === 'costsExternal'">{{ $t('Finanzierung Dritte', {}, { locale: locale }) }}</h3>
                <h3 v-if="financing.id === 'costsEU'">{{ $t('Gesamtkosten EU', {}, { locale: locale }) }}</h3>
                <p>{{ $helpers.formatCurrency(financing.value) }}</p>
            </template>

            <template v-if="linksHTML">
                <h3>{{ $t('Links', {}, { locale: locale }) }}</h3>
                <p v-html="linksHTML"></p>
            </template>

            <template v-if="filesHTML">
                <h3>{{ $t('Downloads', {}, { locale: locale }) }}</h3>
                <p v-html="filesHTML"></p>
            </template>

            <div class="embed-projects-view-sidebar-meta" v-if="project?.createdAt">
                <p>
                    {{ $t('Erfasst von regiosuisse am', {}, { locale: locale })}}: {{ $helpers.formatDate(project.createdAt) }}
                    <template v-if="project?.updatedAt">
                        <br>{{ $t('Zuletzt aktualisiert am', {}, { locale: locale })}}: {{ $helpers.formatDate(project.updatedAt) }}
                    </template>
                </p>
            </div>

            <div v-if="templateHook('projectSidebarAfter', project)" v-html="templateHook('projectSidebarAfter', project)"></div>

        </div>

        <transition name="embed-projects-view-lightbox" mode="out-in">
        
            <div class="embed-projects-view-lightbox" v-if="lightboxImage" @click="clickHideImage()">

                <div class="embed-projects-view-lightbox-content"
                     :style="{backgroundImage: 'url('+$env.HOST+'/api/v1/files/view/'+ lightboxImage.id +'.' + lightboxImage.extension+')'}">
                </div>

                <div class="embed-projects-view-lightbox-description" @click.stop v-if="lightboxImage.description || lightboxImage.copyright">
                    <template v-if="lightboxImage.description">{{ lightboxImage.description }}</template>
                    <template v-if="lightboxImage.description && lightboxImage.copyright"> | </template>
                    <template v-if="lightboxImage.copyright">© {{ lightboxImage.copyright }}</template>
                </div>

                <a class="embed-projects-view-lightbox-prev" @click.stop="clickPrevImage()">
                    <span class="embed-projects-view-lightbox-prev-icon"></span>
                </a>

                <a class="embed-projects-view-lightbox-next" @click.stop="clickNextImage()">
                    <span class="embed-projects-view-lightbox-next-icon"></span>
                </a>

            </div>

        </transition>

    </div>

</template>

<script>

import {mapGetters, mapState} from 'vuex';
import { translateField } from '../utils/filters';

export default {

    data() {
        return {
            lightboxImage: null,
        };
    },

    props: {
        locale: {
            type: String,
            default: 'de',
            required: false,
        },
        project: {
            type: Object,
            required: true,
        },
    },

    emits: [
        'clickClose',
    ],

    computed: {
        ...mapState({
            states: state => state.states.all,
            topics: state => state.topics.all,
            programs: state => state.programs.all,
            instruments: state => state.instruments.all,
        }),
        ...mapGetters({
            getStateById: 'states/getById',
            getTopicById: 'topics/getById',
            getProgramById: 'programs/getById',
            getInstrumentById: 'instruments/getById',
        }),
        statesHTML () {
            let result = [];

            this.project.states.forEach((item) => {

                let row = this.translateField(this.getStateById(item.id), 'name', this.locale);

                result.push(row);

            });

            return result.join(', ');
        },
        topicsHTML () {
            let result = [];

            this.project.topics.forEach((item) => {

                let row = this.translateField(this.getTopicById(item.id), 'name', this.locale);

                result.push(row);

            });

            return result.join(', ');
        },
        programsHTML () {
            let result = [];

            this.project.programs.forEach((item) => {

                let url = this.translateField(this.getProgramById(item.id), 'url', this.locale);
                let row = this.translateField(this.getProgramById(item.id), 'longName', this.locale)
                    || this.translateField(this.getProgramById(item.id), 'name', this.locale);

                if(url) {
                    row = '<a href="'+url+'" target="_blank" title="'+row+'">' + row + '</a>';
                }

                result.push(row);

            });

            return result.join(', ');
        },
        instrumentsHTML () {
            let result = [];

            this.project.instruments.forEach((item) => {

                let row = this.translateField(this.getInstrumentById(item.id), 'name', this.locale);

                result.push(row);

            });

            return result.join(', ');
        },
        linksHTML () {
            let result = [];

            (translateField(this.project, 'links', this.locale) || [])
                .filter(item => item.url && item.label)
                .forEach((item) => {

                let url = item.url.split('://').length > 1 ? item.url : 'http://'+item.url;

                let row = '<a href="'+url+'" target="_blank">'+item.label+'</a>';

                result.push(row);

            });

            return result.join('<br>');
        },
        filesHTML () {
            let result = [];

            translateField(this.project, 'files', this.locale).forEach((item, idx) => {

                let url = this.$env.HOST+'/api/v1/files/download/'+item.id+'.'+item.extension;

                let row = '<a href="'+url+'" download>'+(item.name || ('Datei ' + (idx + 1)))+'</a>';

                result.push(row);

            });

            return result.join('<br>');
        },
    },

    methods: {

        translateField,

        templateHook(name, ...params) {
            if(this?.$clientOptions?.templateHooks?.[name]) {
                return this.$clientOptions.templateHooks[name](this, ...params);
            }

            return null;
        },

        clickClose() {
            this.$emit('clickClose');
        },

        clickShowImage(image) {
            this.lightboxImage = image;
        },

        clickHideImage() {
            this.lightboxImage = null;
        },

        clickPrevImage() {
            let images = this.translateField(this.project, 'images', this.locale);
            let index = images.findIndex(i => i.id === this.lightboxImage.id);

            this.lightboxImage = images[index-1] || images[images.length-1];
        },

        clickNextImage() {
            let images = this.translateField(this.project, 'images', this.locale);
            let index = images.findIndex(i => i.id === this.lightboxImage.id);

            this.lightboxImage = images[index+1] || images[0];
        },

        parseVideoEmbedUrl(url) {

            let matches;

            if(url.indexOf('vimeo') !== -1) {
                matches = url.match(/^https?:\/\/(?:www\.|player\.)?vimeo.com\/(?:channels\/(?:\w+\/)?|groups\/([^\/]*)\/videos\/|album\/(\d+)\/video\/|video\/|)(\d+)(?:$|\/|\?)(?:[?]?.*)$/, url);
                if (matches[3]) {
                    return 'https://player.vimeo.com/video/' + matches[3];
                }
            } else {
                matches = url.match(/^.*(?:(?:youtu\.be\/|v\/|vi\/|u\/\w\/|embed\/)|(?:(?:watch)?\?v(?:i)?=|\&v(?:i)?=))([^#\&\?]*).*/, url);

                if (matches && matches[1]) {
                    return 'https://www.youtube-nocookie.com/embed/' + matches[1];
                }
            }

            return url;
        },

    },

};

</script>