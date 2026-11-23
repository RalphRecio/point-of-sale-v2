/**
 * Browser version. The browser can only print a page, so the receipt is put in a hidden frame
 * and that frame is printed; printing the window would print the till screen instead.
 */
export function printHtml(html: string): Promise<void> {
  return new Promise((resolve, reject) => {
    const frame = document.createElement('iframe');
    frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    frame.srcdoc = html;
    frame.onload = () => {
      const target = frame.contentWindow;
      if (!target) {
        frame.remove();
        reject(new Error('The receipt could not be opened for printing.'));
        return;
      }
      target.focus();
      target.print(); // returns when the print dialog closes
      setTimeout(() => {
        frame.remove();
        resolve();
      }, 500);
    };
    document.body.appendChild(frame);
  });
}
