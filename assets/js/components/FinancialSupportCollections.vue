<template>

    <div class="financial-support-collections-component">

        <div class="financial-support-collections-component-form">

            <div class="financial-support-collections-component-form-header">

                <h3>Finanzhilfe-Kollektionen</h3>

                <div class="financial-support-collections-component-form-header-actions">
                    <router-link :to="'/financial-support-collections/add'" class="button primary">Neue Kollektion erstellen</router-link>
                </div>

            </div>

        </div>

        <div class="financial-support-collections-component-list">

            <router-link class="financial-support-collections-component-list-item"
                         v-for="financialSupportCollection in financialSupportCollections"
                         tag="div"
                         :to="'/financial-support-collections/'+financialSupportCollection.id+'/edit'"
            >

                <div class="financial-support-collections-component-list-item-name">
                    <h3>{{ financialSupportCollection.title }} <span class="material-icons" v-if="financialSupportCollection.isDynamic">auto_fix_high</span></h3>
                    <p v-if="financialSupportCollection.description">{{ financialSupportCollection.description }}</p>
                </div>

                <div class="financial-support-collections-component-list-item-count" v-if="financialSupportCollection.isDynamic">
                    {{ financialSupportCollection.filters.length }} Filter ausgewählt (Dynamisch)
                </div>

                <div class="financial-support-collections-component-list-item-count" v-else>
                    {{ financialSupportCollection.selection.length }} Finanzhilfen ausgewählt
                </div>

            </router-link>

        </div>

    </div>

</template>

<script>
    import { mapState } from 'vuex';

    export default {
        data () {
            return {};
        },
        computed: {
            ...mapState({
                financialSupportCollections: state => state.financialSupportCollections.all,
            }),
        },
        created () {
            this.$store.dispatch('financialSupportCollections/loadAll');
        },
    }
</script>
