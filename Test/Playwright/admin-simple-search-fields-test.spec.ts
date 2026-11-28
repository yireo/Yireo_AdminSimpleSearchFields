import {test, LUMA_THEME} from './lib/admin-simple-search-fields';
import {defineAdminSimpleSearchFieldsTests} from './lib/admin-simple-search-fields-tests';

test.describe('Admin simple search fields (Luma)', function () {
    defineAdminSimpleSearchFieldsTests(LUMA_THEME);
});
