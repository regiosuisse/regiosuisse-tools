const asObject = (value) => (value && typeof value === 'object' && !Array.isArray(value) ? value : {});

/**
 * Makes sure entity.translations holds an object per locale.
 *
 * Empty translation objects are stored as empty JSON arrays by the backend. Values set on an array in a form are
 * dropped when saving, and reading translations.fr[...] fails when the locale is missing entirely.
 */
export const withTranslations = (entity, locales = ['fr', 'it']) => {
    const translations = asObject(entity.translations);

    entity.translations = {...translations};

    locales.forEach((locale) => {
        entity.translations[locale] = asObject(translations[locale]);
    });

    return entity;
};
