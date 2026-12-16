import { usePage } from '@inertiajs/react';
import id from '@/locales/id';
import en from '@/locales/en';

const dictionaries = { id, en };

function getValue(object, path) {
    return path.split('.').reduce((current, key) => {
        if (current && Object.prototype.hasOwnProperty.call(current, key)) {
            return current[key];
        }

        return undefined;
    }, object);
}

/**
 * Hook terjemahan sederhana.
 */
export function useTranslation() {
    const { locale = 'id' } = usePage().props;
    const dictionary = dictionaries[locale] || dictionaries.id;

    function t(key, params = {}) {
        const value = getValue(dictionary, key);

        if (typeof value !== 'string') {
            return key;
        }

        return Object.entries(params)
            .sort(([left], [right]) => right.length - left.length)
            .reduce(
                (result, [param, replacement]) =>
                    result.split(`:${param}`).join(String(replacement)),
                value,
            );
    }

    return { t, locale };
}
