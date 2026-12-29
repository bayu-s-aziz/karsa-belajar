export interface AuthUser {
    id: number;
    name: string;
    username: string;
    email: string | null;
    phone: string | null;
    roles: string[];
    role_label: string;
    permissions: string[];
    portal_home: string;
}

export interface SiteInstitution {
    name: string;
    short_name: string;
    tagline: string | null;
    npsn: string;
    accreditation_grade: string;
    accreditation_valid_until: string | null;
    address: string;
    city: string;
    province: string;
    phone: string;
    whatsapp_number: string;
    email: string;
    service_hours: string;
    social_links: Record<string, string>;
    logo_url: string | null;
    ppdb_is_open: boolean;
    ppdb_active_wave_label: string;
    ppdb_period_label: string | null;
    seo_default_title: string;
    seo_default_description: string;
}

export interface NavProgram {
    id: number;
    code: string;
    slug: string;
    name: string;
    equivalency_label: string;
    category: string;
    is_accepting_ppdb: boolean;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
    warning: string | null;
    ticketCode: string | null;
}

export interface SharedProps {
    [key: string]: unknown;
    appName: string;
    auth: {
        user: AuthUser | null;
    };
    flash: FlashMessages;
    site: {
        institution: SiteInstitution | null;
        navPrograms: NavProgram[];
    };
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}
