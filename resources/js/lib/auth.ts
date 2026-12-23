import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

export const useUser = () => {
    const page = usePage()
    return computed(() => {
        const { user } = page.props.auth
        if (!user) {
            throw new Error('Esta tela exige uma pessoa conectada.')
        }
        return user
    })
}
