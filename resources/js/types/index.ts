import { Settings } from './settings';

export interface AppPageProps {
    app?: {
        user?: User;
        settings?: Settings;
        metadata?: Metadata;
        notifications?: AppNotification[];
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: string;
    has_password: boolean;
}

export interface Metadata {
    app_version: string;
    latest_version: string;
    github_url: string;
    sponsor_urls: Record<string, string>;
    update_available: boolean;
    upload_max_filesize: string;
    upload_max_filesize_bytes: number;
}

export interface AppNotification<T = Record<string, unknown>> {
    id: string;
    type: string;
    data: T;
}

export interface LinkedAccount {
    id: number;
    provider: string;
    email: string | null;
    last_used_at: string | null;
    can_unlink: boolean;
}

export interface PendingLink {
    id: number;
    provider: string;
    expires_at: string;
}

export interface UserListItem extends User {
    linked_providers: string[];
    password_verified_at: string | null;
    pending_links: PendingLink[];
    can_manage: boolean;
}

export interface OAuthProviderOption {
    name: string;
    value: string;
}
