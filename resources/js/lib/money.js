const format = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

/** Recebe centavos. */
export const brl = (cents) => format.format(cents / 100);
export const number = (value) => value.toLocaleString('pt-BR');
export const signedBrl = (cents) => `${cents < 0 ? '−' : '+'} ${brl(Math.abs(cents))}`;
