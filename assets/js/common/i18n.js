import { createI18n } from 'vue-i18n';
import de from '../../../translations/messages+intl-icu.de.yaml';
import fr from '../../../translations/messages+intl-icu.fr.yaml';
import it from '../../../translations/messages+intl-icu.it.yaml';

// Keys are the German texts, so the German file only lists entries that differ from their key and a missing key
// falls back to the key itself. Components pass the locale per call: $t(key, named, { locale }).
const i18n = createI18n({
    legacy: false,
    globalInjection: true,
    locale: 'de',
    fallbackLocale: 'de',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        de,
        fr,
        it,
    },
})

export default i18n;
