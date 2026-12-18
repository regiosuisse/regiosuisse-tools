import '../styles/embed-financial-support-collection.scss';

import { createApp } from 'vue';
import env from './utils/env';
import i18n from './common/i18n';
import helpers from './utils/helpers';
import store from './store';

import EmbedFinancialSupportCollection from './components/EmbedFinancialSupportCollection';

const init = (selector, collectionId, clientOptions = {}) => {

    const app = createApp(EmbedFinancialSupportCollection);

    app.use(env);
    app.use(i18n);
    app.use(helpers);
    app.use(store);

    app.use({
        install: (app, options) => {
            app.config.globalProperties.$clientOptions = {
                ...clientOptions,
                collectionId,
            };
        }
    });

    app.mount(selector);

    return app;

};

window[process.env.INSTANCE_ID+'FinancialSupportCollection'] = init;
