/** Scene lengths in seconds, fitted to the recorded voice-over. */
export const S = {
  logo: 3.5,
  search: 9.6,
  stat: 8.3,
  question: 6,
  solution: 7.8,
  customers: 5.5,
  visibility: 6,
  photosA: 3.9,
  photosB: 3.7,
  models: 6.5,
  contact: 7.3,
};

export const TOTAL_SECONDS =
  S.logo + S.search + S.stat + S.question + S.solution + S.customers +
  S.visibility + S.photosA + S.photosB + S.models + S.contact;

export const FPS = 30;
export const TOTAL_FRAMES = Math.round(TOTAL_SECONDS * FPS);
