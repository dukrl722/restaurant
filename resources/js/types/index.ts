export type Role = 'customer' | 'attendant' | 'admin'
export type MealKey = 'lunch' | 'dinner'

export interface AuthUser {
    name: string
    role: Role
    balance: number
    pendingCredits?: number
}

export interface Paginated<T> {
    data: T[]
    current_page: number
    last_page: number
    prev_page_url: string | null
    next_page_url: string | null
}

export interface Dish {
    id: number
    name: string
    description: string | null
}

export interface Slot {
    time: string
    left: number
}

export interface MealOption {
    key: MealKey
    name: string
    deadline: string
    late: boolean
    lateFee: number
    price: number
    reserved: boolean
    dishes: Dish[]
    slots: Slot[]
}

export interface BalanceEntry {
    id: number
    date: string
    type: string
    title: string
    detail: string | null
    amount: number
    balance: number
}

export interface CreditRequest {
    id: number
    amount: number
    status: 'pending' | 'approved' | 'rejected' | 'cancelled'
    statusLabel: string
    reason: string | null
    date: string
}

export interface RateableDish {
    id: number
    dish: string
    meal: string
    rating: number | null
    comment: string | null
}

export interface SalesPoint {
    key: string
    short: string
    label: string
    lunch: number
    dinner: number
    revenue: number
}
