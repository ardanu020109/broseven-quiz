import { sanitizeColors } from './theme';

const SOCIAL = [
    { name: 'instagram', label: 'Instagram', icon: 'instagram' },
    { name: 'facebook', label: 'Facebook', icon: 'facebook' },
    { name: 'youtube', label: 'YouTube', icon: 'youtube' },
    { name: 'tiktok', label: 'TikTok', icon: 'tiktok' },
    { name: 'x', label: 'X', icon: 'twitter-x' },
];

const ICON = /^[a-z0-9-]{1,50}$/;
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const URL_HTTP = /^https?:\/\/\S+$/i;

const clean = (value) => (value ?? '').trim();
const orNull = (value) => clean(value) || null;
const icon = (value, fallback) => (ICON.test(clean(value)) ? clean(value) : fallback);

// Cerminan WebsiteSettingService::landing() di backend, tetapi dari data draft.
export function buildPreviewData({ form, images, procedures, faqs }) {
    const name = clean(form.site_name) || 'BroSeven! Quiz';
    const digits = clean(form.contact_whatsapp).replace(/\D+/g, '');
    const email = clean(form.contact_email);

    return {
        site: {
            name,
            tagline: orNull(form.site_tagline),
            description: clean(form.site_description),
            logo_url: images.logo.url,
            favicon_url: images.favicon.url,
        },
        hero: {
            tagline: orNull(form.site_tagline),
            title: clean(form.hero_title),
            subtitle: clean(form.hero_subtitle),
            image_url: images.hero_image.url,
        },
        about: {
            title: clean(form.about_title),
            text: clean(form.about_text),
        },
        vision: orNull(form.vision),
        mission: form.mission.map((item) => clean(item.text)).filter(Boolean),
        features: form.features
            .filter((item) => clean(item.title) !== '')
            .map((item) => ({
                icon: icon(item.icon, 'star'),
                title: clean(item.title),
                description: clean(item.description),
            })),
        cta: {
            title: clean(form.cta_title),
            text: clean(form.cta_text),
        },
        contact: {
            email: EMAIL.test(email) ? email : null,
            whatsapp: orNull(form.contact_whatsapp),
            whatsapp_url: digits.length >= 8 ? `https://wa.me/${digits}` : null,
            address: orNull(form.contact_address),
        },
        social: SOCIAL.filter((item) => URL_HTTP.test(clean(form[`social_${item.name}`]))).map(
            (item) => ({ ...item, url: clean(form[`social_${item.name}`]) })
        ),
        footer: {
            text: orNull(form.footer_text),
        },
        procedures: procedures
            .filter((item) => item.is_active)
            .map((item) => ({
                id: item.id,
                title: item.title,
                description: item.description,
                icon: icon(item.icon, 'check2-circle'),
            })),
        faqs: faqs
            .filter((item) => item.is_active)
            .map((item) => ({ id: item.id, question: item.question, answer: item.answer })),
    };
}

export function previewColors(form) {
    return sanitizeColors({
        primary: form.color_primary,
        secondary: form.color_secondary,
        accent: form.color_accent,
        dark: form.color_dark,
        extra: form.color_extra,
    });
}
