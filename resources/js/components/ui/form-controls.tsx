import type * as React from 'react';
import { cn } from '@/lib/utils';

export function Input({ className, type = 'text', ...props }: React.InputHTMLAttributes<HTMLInputElement>) {
    return (
        <input
            type={type}
            className={cn(
                'flex h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14533D] focus-visible:border-[#14533D] disabled:cursor-not-allowed disabled:bg-slate-100 disabled:opacity-60 aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus-visible:ring-red-600',
                className,
            )}
            {...props}
        />
    );
}

export function Textarea({ className, ...props }: React.TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return (
        <textarea
            className={cn(
                'flex min-h-24 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14533D] focus-visible:border-[#14533D] disabled:cursor-not-allowed disabled:bg-slate-100 disabled:opacity-60 aria-[invalid=true]:border-red-600',
                className,
            )}
            {...props}
        />
    );
}

export function SelectNative({ className, ...props }: React.SelectHTMLAttributes<HTMLSelectElement>) {
    return (
        <select
            className={cn(
                'flex h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14533D] focus-visible:border-[#14533D] disabled:cursor-not-allowed disabled:bg-slate-100 disabled:opacity-60',
                className,
            )}
            {...props}
        />
    );
}

export function FieldLabel({
    htmlFor,
    children,
    required = false,
    className,
}: {
    htmlFor?: string;
    children: React.ReactNode;
    required?: boolean;
    className?: string;
}) {
    return (
        <label htmlFor={htmlFor} className={cn('block text-sm font-medium text-slate-700 mb-1.5', className)}>
            {children}
            {required && (
                <span className="text-red-600 ml-0.5" aria-hidden="true">
                    *
                </span>
            )}
        </label>
    );
}

export function FieldError({ message, id }: { message?: string; id?: string }) {
    if (!message) {
        return null;
    }

    return (
        <p id={id} role="alert" className="mt-1 text-xs font-medium text-red-700">
            {message}
        </p>
    );
}
