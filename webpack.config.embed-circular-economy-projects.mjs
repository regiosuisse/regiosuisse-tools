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
    .setOutputPath('public/embed/circular-economy-projects/')
    .setPublicPath(env.HOST + '/embed/circular-economy-projects')
    .setManifestKeyPrefix('embed/circular-economy-projects/')
    .addEntry('embed-circular-economy-projects', './assets/js/embed-circular-economy-projects.js')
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

const embedCircularEconomyProjectsConfig = await Encore.getWebpackConfig();

embedCircularEconomyProjectsConfig.name = 'embed-circular-economy-projects';

Encore.reset();

Encore
    .configureDefinePlugin(options => {
        Object.keys(env).forEach((key) => {
            options['process.env.' + key] = JSON.stringify(env[key]);
        });
        options.__VUE_OPTIONS_API__ = true;
        options.__VUE_PROD_DEVTOOLS__ = false;
    })
    .setOutputPath('public/embed/circular-economy-projects-latest/')
    .setPublicPath(env.HOST + '/embed/circular-economy-projects-latest')
    .setManifestKeyPrefix('embed/circular-economy-projects-latest/')
    .addEntry('embed-circular-economy-projects-latest', './assets/js/embed-circular-economy-projects.js')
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

const embedCircularEconomyProjectsLatestConfig = await Encore.getWebpackConfig();

embedCircularEconomyProjectsLatestConfig.name = 'embed-circular-economy-projects-latest';

// export the final configuration as an array of multiple configurations
export default [
    embedCircularEconomyProjectsConfig,
    embedCircularEconomyProjectsLatestConfig,
];
