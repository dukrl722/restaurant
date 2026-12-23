import type { AuthUser } from './index'

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: {
            appName: string
            auth: { user: AuthUser | null }
            status: string | null
        }
    }
}
