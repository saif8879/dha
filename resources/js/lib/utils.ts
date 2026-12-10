import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}

export const APP_TIME_ZONE = 'Asia/Kolkata';

type DateValue = string | number | Date;

function parseDateValue(value: DateValue): Date {
    if (value instanceof Date || typeof value === 'number') {
        return new Date(value);
    }

    // Offset-less Laravel/MySQL timestamps use the configured India timezone.
    const normalized =
        /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?$/.test(value)
            ? `${value.replace(' ', 'T')}+05:30`
            : value;

    return new Date(normalized);
}

export function formatDateTime(
    value: DateValue | null | undefined,
    fallback = 'Not set',
): string {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    const date = parseDateValue(value);

    if (Number.isNaN(date.getTime())) {
        return fallback;
    }

    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: APP_TIME_ZONE,
    }).format(date);
}

export function formatDate(
    value: DateValue | null | undefined,
    fallback = 'Not set',
    options: Intl.DateTimeFormatOptions = { dateStyle: 'medium' },
): string {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    const date = parseDateValue(value);

    if (Number.isNaN(date.getTime())) {
        return fallback;
    }

    return new Intl.DateTimeFormat('en-IN', {
        ...options,
        timeZone: APP_TIME_ZONE,
    }).format(date);
}

export function formatTime(
    value: DateValue | null | undefined,
    fallback = '',
): string {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    const date = parseDateValue(value);

    if (Number.isNaN(date.getTime())) {
        return fallback;
    }

    return new Intl.DateTimeFormat('en-IN', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: APP_TIME_ZONE,
    }).format(date);
}

export function kolkataDateTimeToIso(value: string): string {
    const withSeconds = value.length === 16 ? `${value}:00` : value;

    return new Date(`${withSeconds}+05:30`).toISOString();
}

export function todayInKolkata(): string {
    const parts = new Intl.DateTimeFormat('en-CA', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        timeZone: APP_TIME_ZONE,
    }).formatToParts();
    const part = (type: Intl.DateTimeFormatPartTypes) =>
        parts.find((item) => item.type === type)?.value ?? '';

    return `${part('year')}-${part('month')}-${part('day')}`;
}
