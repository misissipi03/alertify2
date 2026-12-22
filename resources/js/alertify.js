// Functions the Blade pages call, exposed as window.Alertify.
import { startChat } from './chat';
import * as helpers from './helpers';
import * as maps from './map';
import { startMotion } from './motion';
import * as nearby from './nearby';

window.Alertify = { ...helpers, ...maps, ...nearby, startChat };

document.addEventListener('DOMContentLoaded', startMotion);
