type Replacements = Record<string, string | number>

const files = import.meta.glob<Record<string, string>>('../../../lang/*.json', { import: 'default' })
let messages: Record<string, string> = {}
let loading: Promise<void> | undefined

export const loadMessages = () =>
    (loading ??= (async () => {
        const locale = document.documentElement.lang.replace('-', '_')
        messages = (await files[`../../../lang/${locale}.json`]?.()) ?? {}
    })())

const fill = (text: string, replacements: Replacements) => {
    const names = Object.keys(replacements).sort((a, b) => b.length - a.length)
    return names.length
        ? text.replace(new RegExp(`:(${names.join('|')})`, 'g'), (_, name: string) => String(replacements[name]))
        : text
}

export const t = (key: string, replacements: Replacements = {}) => fill(messages[key] ?? key, replacements)

export const tc = (key: string, count: number, replacements: Replacements = {}) => {
    const [one, many = one] = (messages[key] ?? key).split('|')
    return fill(count === 1 ? one : many, { count, ...replacements })
}
