import js from '@eslint/js';
import prettier from 'eslint-config-prettier';
import vue from 'eslint-plugin-vue';
import { defineConfig } from 'eslint/config';
import ts from 'typescript-eslint';

export default defineConfig(
    js.configs.recommended,
    ts.configs.recommended,
    vue.configs['flat/recommended'],
    {
        files: ['**/*.vue'],
        languageOptions: { parserOptions: { parser: ts.parser } },
    },
    {
        rules: {
            // TypeScript already reports undefined names, including browser globals.
            'no-undef': 'off',
            // Optional props are typed as possibly undefined, which makes a default unnecessary.
            'vue/require-default-prop': 'off',
            '@typescript-eslint/no-explicit-any': 'error',
        },
    },
    prettier,
);
