/**
 * Hooks added under the names used before 1.4.2 (svb.*) keep working: they are
 * also added under the bpsvb.* names the plugin now runs. Imported first by
 * every script entry, so it is in place before any other module runs.
 */
import { aliasHooks } from './hookAliases';

aliasHooks('svb.', 'bpsvb.');
