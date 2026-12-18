import Encore from '@symfony/webpack-encore';
import {env, sassVariables, embedSassVariables, corejsVersion} from './webpack.env.mjs';

// Manually configure the runtime environment if not already configured yet by the "encore" command.
// It's useful when you use tools that rely on webpack.config.js file.
if (!Encore.isRuntimeEnvironmentConfigured()) {
    Encore.configureRuntimeEnvironment(process.env.NODE_ENV || 'dev');
}

Encore.reset();

Encore
    .configureDefinePlugin(options => {
        Object.keys(env).forEach((key) => {
            options['process.env.' + key] = JSON.stringify(env[key]);
        });
        options.__VUE_OPTIONS_API__ = true;
        options.__VUE_PROD_DEVTOOLS__ = false;
    })
    .setOutputPath('public/embed/financial-supports/')
    .setPublicPath(env.HOST + '/embed/financial-supports')
    .setManifestKeyPrefix('embed/financial-supports/')
    .addEntry('embed-financial-supports', './assets/js/embed-financial-supports.js')
    .splitEntryChunks()
    .enableSingleRuntimeChunk()
    .cleanupOutputBeforeBuild()
    .enableBuildNotifications()
    //.enableSourceMaps(!Encore.isProduction())
    .enableSourceMaps(true)
    .enableVersioning(Encore.isProduction())
    .configureBabel((config) => {
        // replaces preset-env's "useBuiltIns: usage" option, removed in babel 8
        config.plugins.push(['polyfill-corejs3', { method: 'usage-global', version: corejsVersion }]);
    })
    .addRule({
        test: /\.ya?ml$/,
        use: 'yaml-loader',
    })
    .enableSassLoader(() => {
        return {
            additionalData: embedSassVariables,
        };
    })
    .enableVueLoader(() => {
    }, {
        runtimeCompilerBuild: false
    })
    .copyFiles({
        from: './assets/images',
        to: 'images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
    .copyFiles({
        from: './assets/custom/images',
        to: 'custom/images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
;

const embedFinancialSupportsConfig = await Encore.getWebpackConfig();

embedFinancialSupportsConfig.name = 'embed-financial-supports';

Encore.reset();

Encore
    .configureDefinePlugin(options => {
        Object.keys(env).forEach((key) => {
            options['process.env.' + key] = JSON.stringify(env[key]);
        });
        options.__VUE_OPTIONS_API__ = true;
        options.__VUE_PROD_DEVTOOLS__ = false;
    })
    .setOutputPath('public/embed/financial-supports-latest/')
    .setPublicPath(env.HOST + '/embed/financial-supports-latest')
    .setManifestKeyPrefix('embed/financial-supports-latest/')
    .addEntry('embed-financial-supports-latest', './assets/js/embed-financial-supports.js')
    .disableSingleRuntimeChunk()
    .cleanupOutputBeforeBuild()
    .enableBuildNotifications()
    //.enableSourceMaps(!Encore.isProduction())
    .enableSourceMaps(true)
    .configureBabel((config) => {
        // replaces preset-env's "useBuiltIns: usage" option, removed in babel 8
        config.plugins.push(['polyfill-corejs3', { method: 'usage-global', version: corejsVersion }]);
    })
    .addRule({
        test: /\.ya?ml$/,
        use: 'yaml-loader',
    })
    .enableSassLoader(() => {
        return {
            additionalData: embedSassVariables,
        };
    })
    .enableVueLoader(() => {
    }, {
        runtimeCompilerBuild: false
    })
    .copyFiles({
        from: './assets/images',
        to: 'images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
    .copyFiles({
        from: './assets/custom/images',
        to: 'custom/images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
;

const embedFinancialSupportsLatestConfig = await Encore.getWebpackConfig();

embedFinancialSupportsLatestConfig.name = 'embed-financial-supports-latest';

Encore.reset();

Encore
    .configureDefinePlugin(options => {
        Object.keys(env).forEach((key) => {
            options['process.env.' + key] = JSON.stringify(env[key]);
        });
        options.__VUE_OPTIONS_API__ = true;
        options.__VUE_PROD_DEVTOOLS__ = false;
    })
    .setOutputPath('public/embed/financial-support-collection/')
    .setPublicPath(env.HOST + '/embed/financial-support-collection')
    .setManifestKeyPrefix('embed/financial-support-collection/')
    .addEntry('embed-financial-support-collection', './assets/js/embed-financial-support-collection.js')
    .splitEntryChunks()
    .enableSingleRuntimeChunk()
    .cleanupOutputBeforeBuild()
    .enableBuildNotifications()
    //.enableSourceMaps(!Encore.isProduction())
    .enableSourceMaps(true)
    .enableVersioning(Encore.isProduction())
    .configureBabel((config) => {
        // replaces preset-env's "useBuiltIns: usage" option, removed in babel 8
        config.plugins.push(['polyfill-corejs3', { method: 'usage-global', version: corejsVersion }]);
    })
    .addRule({
        test: /\.ya?ml$/,
        use: 'yaml-loader',
    })
    .enableSassLoader(() => {
        return {
            additionalData: embedSassVariables,
        };
    })
    .enableVueLoader(() => {
    }, {
        runtimeCompilerBuild: false
    })
    .copyFiles({
        from: './assets/images',
        to: 'images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
    .copyFiles({
        from: './assets/custom/images',
        to: 'custom/images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
;

const embedFinancialSupportCollectionConfig = await Encore.getWebpackConfig();

embedFinancialSupportCollectionConfig.name = 'embed-financial-support-collection';

Encore.reset();

Encore
    .configureDefinePlugin(options => {
        Object.keys(env).forEach((key) => {
            options['process.env.' + key] = JSON.stringify(env[key]);
        });
        options.__VUE_OPTIONS_API__ = true;
        options.__VUE_PROD_DEVTOOLS__ = false;
    })
    .setOutputPath('public/embed/financial-support-collection-latest/')
    .setPublicPath(env.HOST + '/embed/financial-support-collection-latest')
    .setManifestKeyPrefix('embed/financial-support-collection-latest/')
    .addEntry('embed-financial-support-collection-latest', './assets/js/embed-financial-support-collection.js')
    .disableSingleRuntimeChunk()
    .cleanupOutputBeforeBuild()
    .enableBuildNotifications()
    //.enableSourceMaps(!Encore.isProduction())
    .enableSourceMaps(true)
    .configureBabel((config) => {
        // replaces preset-env's "useBuiltIns: usage" option, removed in babel 8
        config.plugins.push(['polyfill-corejs3', { method: 'usage-global', version: corejsVersion }]);
    })
    .addRule({
        test: /\.ya?ml$/,
        use: 'yaml-loader',
    })
    .enableSassLoader(() => {
        return {
            additionalData: embedSassVariables,
        };
    })
    .enableVueLoader(() => {
    }, {
        runtimeCompilerBuild: false
    })
    .copyFiles({
        from: './assets/images',
        to: 'images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
    .copyFiles({
        from: './assets/custom/images',
        to: 'custom/images/[path][name].[hash:8].[ext]',
        pattern: /\.(png|jpg|jpeg|gif|svg|pdf)$/
    })
;

const embedFinancialSupportCollectionLatestConfig = await Encore.getWebpackConfig();

embedFinancialSupportCollectionLatestConfig.name = 'embed-financial-support-collection-latest';

// export the final configuration as an array of multiple configurations
export default [
    embedFinancialSupportsConfig,
    embedFinancialSupportsLatestConfig,
    embedFinancialSupportCollectionConfig,
    embedFinancialSupportCollectionLatestConfig,
];
