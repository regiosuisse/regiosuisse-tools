// Encore keeps its configuration in global state, so the configs must be loaded one after another.
const configFiles = [
    './webpack.config.app.mjs',
    './webpack.config.embed-projects.mjs',
    './webpack.config.embed-events.mjs',
    './webpack.config.embed-educations.mjs',
    './webpack.config.embed-jobs.mjs',
    './webpack.config.embed-regions.mjs',
    './webpack.config.embed-posts.mjs',
    './webpack.config.embed-contacts.mjs',
    './webpack.config.embed-circular-economy-projects.mjs',
    './webpack.config.embed-publications.mjs',
    './webpack.config.embed-financial-supports.mjs',
    './webpack.config.embed-feedback.mjs',
];

const configs = [];

for (const configFile of configFiles) {
    configs.push(...(await import(configFile)).default);
}

// export the final configuration as an array of multiple configurations
export default configs;
