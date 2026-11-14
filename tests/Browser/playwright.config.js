import { defineConfig, devices } from '@playwright/test';

// Testes de navegador do Tecnocel (lote 1.6a). Rodam via tests/Browser/run.ps1 contra um ambiente descartavel.
export default defineConfig({
    testDir: './specs',
    outputDir: './out/results',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [['list'], ['json', { outputFile: './out/relatorio.json' }]],
    use: {
        baseURL: process.env.BASE_URL ?? 'http://web-browser',
        locale: 'pt-BR',
        ...devices['Desktop Chrome'],
    },
    projects: [
        { name: 'onboarding', testMatch: /onboarding\.spec\.js/ },
        {
            name: 'telas',
            testMatch: /^(?!.*onboarding).*\.spec\.js$/,
            dependencies: ['onboarding'],
            use: { storageState: './out/admin.json' },
        },
    ],
});
