import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import enIN from './locales/en-IN.json';
import hiLatnIN from './locales/hi-Latn-IN.json';

void i18n.use(initReactI18next).init({
    resources: {'en-IN': {translation: enIN}, 'hi-Latn-IN': {translation: hiLatnIN}},
    lng: 'en-IN',
    fallbackLng: 'en-IN',
    interpolation: {escapeValue: false},
});

export default i18n;
