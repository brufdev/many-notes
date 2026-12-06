export interface Settings {
    local_auth_enabled: boolean;
    oauth_enabled: boolean;
    demo: DemoSettings | null;
}

export interface DemoSettings {
    account_lifetime: number;
    ends_in: number | null;
    sponsor: DemoSponsor | null;
}

export interface DemoSponsor {
    name: string;
    url: string | null;
    logo: string | null;
}

export interface AdminEditableSettings {
    registration: boolean;
    auto_update_check: boolean;
}
