import { cva, type VariantProps } from 'class-variance-authority';
import type * as React from 'react';
import { cn } from '@/lib/utils';

const badgeVariants = cva(
    'inline-flex items-center gap-1 rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset',
    {
        variants: {
            tone: {
                primary: 'bg-[#E9F3EE] text-[#14533D] ring-[#14533D]/20',
                accent: 'bg-[#FDF1E7] text-[#9A4B12] ring-[#B85D19]/25',
                success: 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
                warning: 'bg-amber-50 text-amber-800 ring-amber-600/20',
                danger: 'bg-red-50 text-red-800 ring-red-600/20',
                info: 'bg-blue-50 text-blue-800 ring-blue-600/20',
                neutral: 'bg-slate-100 text-slate-700 ring-slate-300',
            },
        },
        defaultVariants: {
            tone: 'neutral',
        },
    },
);

export interface BadgeProps
    extends React.HTMLAttributes<HTMLSpanElement>,
        VariantProps<typeof badgeVariants> {}

export function Badge({ className, tone, ...props }: BadgeProps) {
    return <span className={cn(badgeVariants({ tone, className }))} {...props} />;
}

export function Card({ className, ...props }: React.HTMLAttributes<HTMLDivElement>) {
    return (
        <div
            className={cn('rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]', className)}
            {...props}
        />
    );
}
