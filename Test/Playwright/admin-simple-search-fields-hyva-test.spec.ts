import {test, HYVA_THEME} from './lib/admin-simple-search-fields';
import {defineAdminSimpleSearchFieldsTests} from './lib/admin-simple-search-fields-tests';

test.describe('Admin simple search fields (Hyva)', function () {
    defineAdminSimpleSearchFieldsTests(HYVA_THEME);
});
