const format = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })

export const brl = (cents: number) => format.format(cents / 100)
export const number = (value: number) => value.toLocaleString('pt-BR')
export const signedBrl = (cents: number) => `${cents < 0 ? '−' : '+'} ${brl(Math.abs(cents))}`
