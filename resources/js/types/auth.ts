export type User = {
    name: string;
    email: string;
    avatar?: string;
};

export type Auth = {
    user: User;
};

export type Permissions = {
    manage_team: boolean;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
