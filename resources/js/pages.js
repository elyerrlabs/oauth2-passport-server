/**
 * OAuth2 Passport Server — a centralized, modular authorization server
 * implementing OAuth 2.0 and OpenID Connect specifications.
 *
 * Copyright (c) 2026 Elvis Yerel Roman Concha
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * Author: Elvis Yerel Roman Concha
 * Contact: yerel9212@yahoo.es
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
import flatpickr from "flatpickr";
import { $notify } from "@/config/notify.js";
import { setupI18n, __ } from "@/config/locale.js";
import { $server } from "@/config/axios.js";
import $ from 'jquery';
import { Passkeys } from '@laravel/passkeys';

setupI18n();
window.$notify = $notify;
window.$server = $server;
window.__ = __;
window.$ = window.jQuery = $;
window.Passkeys = Passkeys;

flatpickr(".date", {
  dateFormat: "Y-m-d",
  locale: "en",
  maxDate: "today",
});

flatpickr(".datetime", {
  enableTime: true,
  dateFormat: "Y-m-d H:i",
  locale: "en",
  maxDate: "today",
  minuteIncrement: 1,
});

flatpickr(".range", {
  mode: "range",
  enableTime: true,
  dateFormat: "Y-m-d H:i",
  locale: "en",
  maxDate: "today",
  minuteIncrement: 1,
});
