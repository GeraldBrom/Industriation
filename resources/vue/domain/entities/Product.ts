export class Product {
  constructor(
    public readonly id: number,
    public readonly name: string,
    public readonly sku: string,
    public readonly price: number,
    public readonly mainImage?: string,
    public readonly slug?: string
  ) {}

  static fromApiResponse(data: any): Product {
    return new Product(
      data.id,
      data.name,
      data.sku,
      data.price,
      data.main_image,
      data.slug
    )
  }

  toApiPayload(): any {
    return {
      id: this.id,
      name: this.name,
      sku: this.sku,
      price: this.price,
      main_image: this.mainImage,
      slug: this.slug
    }
  }
}
