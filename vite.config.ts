import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

const controlStatements = ['if', 'return', 'for', 'while', 'do', 'switch', 'try', 'throw'];

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
    ]),
    lint: {
        plugins: ['eslint', 'typescript', 'unicorn', 'oxc', 'import', 'vue'],
        jsPlugins: ['@stylistic/eslint-plugin'],
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        rules: {
            curly: ['error', 'all'],
            'typescript/no-explicit-any': 'off',
            'typescript/consistent-type-imports': ['error', { prefer: 'type-imports', fixStyle: 'separate-type-imports' }],
            'import/consistent-type-specifier-style': ['error', 'prefer-top-level'],
            '@stylistic/brace-style': ['error', '1tbs', { allowSingleLine: false }],
            '@stylistic/padding-line-between-statements': [
                'error',
                ...controlStatements.flatMap((statement) => [
                    { blankLine: 'always', prev: '*', next: statement },
                    { blankLine: 'always', prev: statement, next: '*' },
                ]),
            ],
        },
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 200,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            '.ai/**',
            '.claude/**',
            '**/*.md',
            '.mcp.json',
            'boost.json',
            'composer.json',
            'package.json',
            'tsconfig.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        overrides: [
            {
                files: ['**/*.yml', '**/*.yaml'],
                options: { tabWidth: 2 },
            },
        ],
        sortImports: {
            groups: ['builtin', 'external', 'internal', 'parent', 'sibling', 'index'],
            internalPattern: ['@/'],
            ignoreCase: true,
            newlinesBetween: false,
        },
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
