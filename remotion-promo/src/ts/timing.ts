/** Scene lengths in seconds, fitted tightly to the recorded voice-over. */
export const S = {
  logo: 2.3,
  search: 9.3,
  stat: 8.0,
  question: 4.4,
  solution: 7.5,
  customers: 3.6,
  visibility: 4.3,
  photosA: 3.8,
  photosB: 3.5,
  models: 6.2,
  contact: 7.6,
};

export const TOTAL_SECONDS =
  S.logo + S.search + S.stat + S.question + S.solution + S.customers +
  S.visibility + S.photosA + S.photosB + S.models + S.contact;

export const FPS = 30;
export const TOTAL_FRAMES = Math.round(TOTAL_SECONDS * FPS);
