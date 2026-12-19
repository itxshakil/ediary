import './bootstrap';
import { initRelativeDates } from './modules/relative-dates';
import { initFloatingShare } from './modules/share';
import { initPwaExperience } from './modules/pwa';
import { initDictation } from './modules/dictation';
import { initToasts } from './modules/toast';
import { initMoodPickers } from './modules/mood-picker';
import { initOfflineSync } from './modules/offline-store';
import { initEntryForms } from './modules/entry-form';
import { initClickTracking } from './modules/analytics';
import { initPasswordToggles } from './modules/password-toggle';
import { initTimezoneFields } from './modules/timezone';
import { initWritingPrompts } from './modules/writing-prompt';
import { initLogoutForms } from './modules/logout';
import { initLikes } from './modules/like';
import { initFollow } from './modules/follow';
import { initBusyForms } from './modules/busy-button';
import { initProfile } from './modules/profile';

initToasts();
initClickTracking();
initPasswordToggles();
initLogoutForms();
initLikes();
initFollow();
initBusyForms();
initPwaExperience();

document.addEventListener('DOMContentLoaded', () => {
    initRelativeDates();
    initFloatingShare();
    initDictation();
    initMoodPickers();
    initEntryForms();
    initTimezoneFields();
    initWritingPrompts();
    initProfile();
    initOfflineSync();
});
