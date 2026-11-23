import * as Print from 'expo-print';

/** Sends a document to the tablet's print dialog, which hands it to the Bluetooth printer. */
export const printHtml = (html: string) => Print.printAsync({ html });
