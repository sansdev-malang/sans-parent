export type User = {
    id: number;
    name: string;
    email: string;
    role: 'super_admin' | 'admin' | 'parent';
    unit?: 'paud' | 'sd' | 'smp' | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type StudentEnrollment = {
    id: number;
    unit: string;
    unit_label: string;
    sub_unit?: string | null;
    nis: string;
    classroom: string;
    academic_year: string;
    status: string;
    status_label: string;
    is_alumni: boolean;
    graduation_year?: string | null;
    continued_school?: string | null;
};

export type Student = {
    id: number;
    unit: 'paud' | 'sd' | 'smp' | (string & {});
    unit_label?: string;
    sub_unit?: string | null;
    nis: string;
    nisn?: string | null;
    nik?: string | null;
    person_key?: string | null;
    name: string;
    nickname?: string | null;
    gender: 'L' | 'P';
    classroom: string;
    academic_year: string;
    birth_date?: string | null;
    birth_place?: string | null;
    photo_url?: string | null;
    status: string;
    status_label?: string;
    is_alumni?: boolean;
    has_active_enrollment?: boolean;
    graduation_year?: string | null;
    diploma_number?: string | null;
    continued_school?: string | null;
    enrollments?: StudentEnrollment[];
    pivot?: {
        relationship: 'ayah' | 'ibu' | 'wali';
        is_primary: boolean;
    };
};

export type Auth = {
    user: User;
    isSuperAdmin?: boolean;
    isAdmin?: boolean;
    isUnitAdmin?: boolean;
    userUnit?: string | null;
    isImpersonating?: boolean;
    impersonatedParent?: {
        id: number;
        name: string;
        email?: string | null;
        phone?: string | null;
    } | null;
    students: Student[];
    activeStudent: Student | null;
    isAlumni?: boolean;
    portalFeatures?: Record<string, boolean> | null;
    portalMaintenance?: boolean;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
