/**
 * Interruptor del catering de los espacios. El hotel no quiere venderlo por
 * ahora (diciembre de 2026): con `false` no se ofrece en la reserva, el
 * servidor no lo cobra y no se menciona en los textos. No se ha borrado nada:
 * para volver a venderlo basta con ponerlo en `true` y publicar.
 *
 * No afecta a lo ya vendido: un pago con catering se confirma igual y su
 * correo lo detalla.
 */
export const CATERING_ACTIVE: boolean = false;

/** Cómo se quita la mención suelta («montaje de un catering, decoración…») en cada idioma. */
const MENTIONS: [string, string][] = [
  ['den Aufbau eines Caterings, ', ''],
  ['Aufbau eines Caterings, ', ''],
  ['d’un traiteur, ', 'de '],
  ['un traiteur, ', ''],
  ['un catering, ', ''],
  ['Catering, ', ''],
  ['catering, ', ''],
  ['traiteur, ', ''],
];

/** La frase sin la mención del catering mientras esté oculto. */
export function withoutCatering(text: string): string {
  return CATERING_ACTIVE ? text : MENTIONS.reduce((s, [from, to]) => s.replaceAll(from, to), text);
}
