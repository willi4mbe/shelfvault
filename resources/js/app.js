import Alpine from 'alpinejs';
import { libraryFlow } from './library-flow';
import { metadataLookup } from './metadata-lookup';
import { secretField } from './secret-field';

window.Alpine = Alpine;

Alpine.data('libraryFlow', libraryFlow);
Alpine.data('metadataLookup', metadataLookup);
Alpine.data('secretField', secretField);

Alpine.start();
