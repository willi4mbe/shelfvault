import Alpine from 'alpinejs';
import { libraryShelf } from './library-shelf';
import { metadataLookup } from './metadata-lookup';
import { secretField } from './secret-field';

window.Alpine = Alpine;

Alpine.data('libraryShelf', libraryShelf);
Alpine.data('metadataLookup', metadataLookup);
Alpine.data('secretField', secretField);

Alpine.start();
